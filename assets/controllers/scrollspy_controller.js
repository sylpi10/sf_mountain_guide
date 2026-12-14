import { Controller } from '@hotwired/stimulus';

// Pills de la fiche sortie : met en avant (aria-current) le lien du bloc en cours de lecture.
// Sans JS, les liens restent de simples ancres.
export default class extends Controller {
    static targets = ['link'];

    connect() {
        this.sections = this.linkTargets
            .map((link) => document.getElementById(decodeURIComponent(link.hash.slice(1))))
            .filter(Boolean);
        this.onScroll = this.onScroll.bind(this);
        window.addEventListener('scroll', this.onScroll, { passive: true });
        this.onScroll();
    }

    disconnect() {
        window.removeEventListener('scroll', this.onScroll);
        cancelAnimationFrame(this.frame);
    }

    onScroll() {
        cancelAnimationFrame(this.frame);
        this.frame = requestAnimationFrame(() => this.update());
    }

    // bloc actif : le dernier dont le haut est passé sous la ligne de lecture (menu fixe + pills)
    update() {
        const line = this.element.getBoundingClientRect().bottom + 40;
        let active = null;
        for (const section of this.sections) {
            if (section.getBoundingClientRect().top <= line) {
                active = section;
            }
        }
        if (active === this.active) {
            return;
        }
        this.active = active;

        this.linkTargets.forEach((link) => {
            if (active !== null && link.hash === '#' + active.id) {
                link.setAttribute('aria-current', 'true');
                // sur mobile, la pill active reste visible dans la barre qui défile horizontalement
                link.parentElement.parentElement.scrollTo({ left: link.offsetLeft - 12, behavior: 'smooth' });
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }
}
