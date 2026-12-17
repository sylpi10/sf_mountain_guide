import { Controller } from '@hotwired/stimulus';

// Bandeau « Appeler / Contact » fixé en bas (mobile) : masqué dès que le formulaire
// de contact (et le pied de page qui le suit) entre à l'écran, il n'y sert plus à rien
export default class extends Controller {
    static values = { target: { type: String, default: '#contact-form' } };

    connect() {
        const form = document.querySelector(this.targetValue);
        if (!form) return;
        this.observer = new IntersectionObserver(([entry]) => {
            this.element.classList.toggle('is-hidden', entry.isIntersecting);
        });
        this.observer.observe(form);
    }

    disconnect() {
        this.observer?.disconnect();
    }
}
