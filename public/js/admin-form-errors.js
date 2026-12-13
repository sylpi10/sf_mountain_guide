// Formulaire admin refusé : ouvre l'onglet de la première erreur et fait défiler jusqu'à elle,
// sinon le message peut rester hors écran (ex. description en bas de l'onglet) et l'admin croit que rien ne se passe.
document.addEventListener('DOMContentLoaded', () => {
    const error = document.querySelector('form .invalid-feedback');
    if (!error) {
        return;
    }

    const pane = error.closest('.tab-pane');
    if (pane && !pane.classList.contains('active')) {
        document.querySelector(`[data-bs-toggle="tab"][href="#${pane.id}"], [data-bs-target="#${pane.id}"]`)?.click();
    }

    // l'éditeur riche est initialisé après le chargement : on attend qu'il soit en place
    setTimeout(() => {
        const field = error.closest('.form-group, .field-text, .field-textarea') ?? error;
        field.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, 300);
});
