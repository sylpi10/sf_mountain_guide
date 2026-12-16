// Point focal des photos (champs ajoutés par FocalPointFieldsTrait) : un clic sur la photo choisit la zone
// gardée visible quand elle est recadrée sur le site ; aperçus des recadrages en direct.
// Rien n'est enregistré avant « Sauvegarder » : le script ne fait que remplir les champs X / Y.
(() => {
    // proportions réelles des cadres du site (largeur / hauteur)
    const FORMATS = {
        hero: [
            { label: 'Bandeau ordinateur', ratio: 2 },
            { label: 'Bandeau mobile', ratio: 375 / 650 },
        ],
        card: [
            { label: 'Carte ordinateur', ratio: 1 },
            { label: 'Carte mobile', ratio: 4 / 3 },
        ],
    };

    const init = () => {
        // champs X / Y regroupés par photo
        const groups = new Map();
        document.querySelectorAll('input[data-focus-image]').forEach((input) => {
            const key = input.dataset.focusImage;
            const group = groups.get(key) ?? { formats: input.dataset.focusFormats };
            group[input.dataset.focusAxis] = input;
            groups.set(key, group);
        });
        groups.forEach((group, fileField) => {
            if (group.x && group.y) {
                build(fileField, group);
            }
        });
    };

    const build = (fileField, { x, y, formats }) => {
        const fileInput = document.querySelector(`input[type="file"][name$="[${fileField}][file]"]`);
        const vichBox = fileInput?.closest('.ea-vich-image');
        // photo en grand si disponible (lien de la vignette), sinon la vignette
        let src = vichBox?.querySelector('a.ea-lightbox-thumbnail')?.getAttribute('href') ?? vichBox?.querySelector('img')?.getAttribute('src') ?? null;

        const picker = document.createElement('div');
        picker.className = 'focal-picker col-12';
        picker.innerHTML = `
            <p class="focal-help">Cliquez (ou faites glisser) sur la zone de la photo à garder visible : visage, sommet, cordée… Les aperçus montrent le recadrage sur le site.</p>
            <p class="focal-empty">Ajoutez une photo pour régler son cadrage.</p>
            <div class="focal-body">
                <div class="focal-main"><img alt="" draggable="false"><span class="focal-dot"></span></div>
                <div class="focal-previews"></div>
            </div>`;
        const main = picker.querySelector('.focal-main');
        const img = main.querySelector('img');
        const dot = main.querySelector('.focal-dot');
        const previews = (formats ?? '').split(',').flatMap((key) => FORMATS[key.trim()] ?? []).map(({ label, ratio }) => {
            const figure = document.createElement('figure');
            figure.innerHTML = `<div class="focal-frame" style="aspect-ratio: ${ratio}"></div><figcaption>${label}</figcaption>`;
            picker.querySelector('.focal-previews').append(figure);
            return figure.firstElementChild;
        });

        const clamp = (value) => Math.max(0, Math.min(100, Math.round(Number.isFinite(value) ? value : 50)));
        const render = () => {
            const px = clamp(parseFloat(x.value));
            const py = clamp(parseFloat(y.value));
            dot.style.left = `${px}%`;
            dot.style.top = `${py}%`;
            previews.forEach((frame) => {
                frame.style.backgroundImage = src ? `url("${src}")` : '';
                frame.style.backgroundPosition = `${px}% ${py}%`;
            });
            picker.classList.toggle('is-empty', !src);
            if (src && img.getAttribute('src') !== src) {
                img.src = src;
            }
        };
        const setFromPointer = (event) => {
            const box = img.getBoundingClientRect();
            x.value = clamp(((event.clientX - box.left) / box.width) * 100);
            y.value = clamp(((event.clientY - box.top) / box.height) * 100);
            render();
        };

        main.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            main.setPointerCapture(event.pointerId);
            setFromPointer(event);
        });
        main.addEventListener('pointermove', (event) => {
            if (main.hasPointerCapture(event.pointerId)) {
                setFromPointer(event);
            }
        });
        [x, y].forEach((input) => input.addEventListener('input', render));
        // nouvelle photo choisie : aperçu immédiat, avant l'enregistrement
        fileInput?.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            if (file) {
                src = URL.createObjectURL(file);
                render();
            }
        });

        // sous les champs X / Y, sur toute la largeur du formulaire
        let anchor = y.closest('.form-group') ?? y.parentElement;
        if (/\bcol-/.test(anchor.parentElement?.className ?? '')) {
            anchor = anchor.parentElement;
        }
        anchor.after(picker);
        // la photo est déjà affichée en grand dans l'aperçu : vignette d'EasyAdmin masquée
        vichBox?.classList.add('has-focal-picker');
        render();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
