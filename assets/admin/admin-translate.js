// Bouton « Traduire en anglais » des formulaires admin (AutoTranslateTrait + TranslateController).
// Remplit les champs EN à partir des champs FR saisis ; rien n'est enregistré avant « Sauvegarder ».
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-action-name="translate"][data-translate-fields]');
    if (!button) {
        return;
    }
    event.preventDefault();
    if (button.classList.contains('disabled')) {
        return;
    }

    const form = document.getElementById(button.getAttribute('form')) ?? document.querySelector('form.ea-edit-form, form.ea-new-form');
    if (!form) {
        return;
    }

    // paires FR → EN présentes dans le formulaire, dont le champ FR est rempli
    const pairs = Object.entries(JSON.parse(button.dataset.translateFields))
        .map(([source, target]) => ({ source: findField(form, source), target: findField(form, target) }))
        .filter(({ source, target }) => source && target && !isEmpty(getValue(source)));

    if (pairs.length === 0) {
        alert('Remplissez d\'abord les champs en français.');
        return;
    }

    let chosen = pairs.filter(({ target }) => isEmpty(getValue(target)));
    const filled = pairs.filter(({ target }) => !isEmpty(getValue(target)));
    if (filled.length > 0) {
        const choice = await askOverwrite(filled.map(({ target }) => labelOf(target)));
        if (choice === 'cancel') {
            return;
        }
        if (choice === 'all') {
            chosen = pairs;
        }
    }
    if (chosen.length === 0) {
        alert('Tous les champs anglais sont déjà remplis.');
        return;
    }

    const fields = Object.fromEntries(chosen.map(({ source }) => [source.dataset.translateName, getValue(source)]));
    const targets = Object.fromEntries(pairs.map(({ target }) => [target.dataset.translateName, target]));

    const label = button.querySelector('.action-label');
    const initialLabel = label?.textContent;
    button.classList.add('disabled');
    if (label) {
        label.textContent = 'Traduction en cours…';
    }
    form.querySelectorAll('.js-translate-note').forEach((note) => note.remove());

    try {
        const response = await fetch(button.href, {
            method: 'POST',
            // le serveur abandonne DeepL au bout de 25 s : au-delà, on n'attend plus
            signal: AbortSignal.timeout(40000),
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': button.dataset.translateToken },
            body: JSON.stringify({ fields }),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.error ?? 'La traduction a échoué.');
        }

        Object.entries(data.translations).forEach(([name, text]) => {
            if (targets[name]) {
                setValue(targets[name], text);
                highlight(targets[name]);
            }
        });
        Object.entries(data.warnings).forEach(([name, message]) => targets[name] && addNote(targets[name], message, 'warning'));
        Object.entries(data.skipped).forEach(([name, message]) => targets[name] && addNote(targets[name], message, 'info'));

        const count = Object.keys(data.translations).length;
        const glossary = data.glossary ? 'Glossaire montagne appliqué.' : '⚠️ Glossaire montagne NON appliqué (DEEPL_GLOSSARY_ID vide côté serveur).';
        alert(count > 0
            ? `${count} champ(s) anglais rempli(s), surlignés en jaune. Relisez-les puis enregistrez la fiche.\n${glossary}`
            : `Aucun champ n'a été traduit.\n${glossary}`);
    } catch (error) {
        alert(error.name === 'TimeoutError'
            ? 'Le service de traduction ne répond pas. Réessayez plus tard.'
            : error.message);
    } finally {
        button.classList.remove('disabled');
        if (label) {
            label.textContent = initialLabel;
        }
    }
});

// champ du formulaire EasyAdmin par nom de propriété (ex. Outing[titleEn])
function findField(form, name) {
    const field = form.querySelector(`[name$="[${name}]"]`);
    if (field) {
        field.dataset.translateName = name;
    }

    return field;
}

function getValue(field) {
    return field.ckeditor ? field.ckeditor.getData() : field.value;
}

function setValue(field, value) {
    if (field.ckeditor) {
        // champ anglais resté en mode HTML : retour au mode visuel, sinon la zone de code garderait l'ancien texte
        field.ckeditor.plugins.get('SourceEditing').isSourceEditingMode = false;
        field.ckeditor.setData(value);
    } else if (trixOf(field)) {
        trixOf(field).editor.loadHTML(value);
    } else {
        field.value = value;
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

function trixOf(field) {
    return field.id ? document.querySelector(`trix-editor[input="${field.id}"]`) : null;
}

function isEmpty(value) {
    const div = document.createElement('div');
    div.innerHTML = value ?? '';

    return div.textContent.trim() === '';
}

function labelOf(field) {
    return document.querySelector(`label[for="${field.id}"]`)?.textContent.trim() || field.dataset.translateName;
}

// élément visible du champ : éditeur CKEditor / Trix, sinon le champ lui-même
function visibleElement(field) {
    if (field.ckeditor) {
        return field.ckeditor.ui.element ?? field;
    }

    return trixOf(field) ?? field;
}

function highlight(field) {
    const element = visibleElement(field);
    element.classList.add('translate-filled');
    element.addEventListener('focusin', () => element.classList.remove('translate-filled'), { once: true });
}

function addNote(field, message, type) {
    const note = document.createElement('div');
    note.className = `js-translate-note translate-note translate-note--${type}`;
    note.textContent = message;
    visibleElement(field).after(note);
}

// fenêtre à 3 choix quand des champs anglais sont déjà remplis
function askOverwrite(labels) {
    return new Promise((resolve) => {
        const dialog = document.createElement('dialog');
        dialog.className = 'translate-dialog';

        const title = document.createElement('p');
        title.className = 'fw-bold';
        title.textContent = `${labels.length} champ(s) anglais déjà rempli(s) :`;
        const list = document.createElement('ul');
        labels.forEach((text) => {
            const item = document.createElement('li');
            item.textContent = text;
            list.append(item);
        });

        const actions = document.createElement('div');
        actions.className = 'translate-dialog__actions';
        [
            ['empty', 'Compléter uniquement les champs vides', 'btn btn-primary'],
            ['all', 'Tout retraduire (remplace l\'existant)', 'btn btn-warning'],
            ['cancel', 'Annuler', 'btn btn-secondary'],
        ].forEach(([value, text, className]) => {
            const choice = document.createElement('button');
            choice.type = 'button';
            choice.className = className;
            choice.textContent = text;
            choice.addEventListener('click', () => dialog.close(value));
            actions.append(choice);
        });

        dialog.append(title, list, actions);
        dialog.addEventListener('close', () => {
            resolve(dialog.returnValue || 'cancel');
            dialog.remove();
        });
        document.body.append(dialog);
        dialog.showModal();
    });
}
