import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    submit() {
        this.element.requestSubmit();
    }

    static targets = ["button"];

    connect() {
        this.buttonTarget.hidden = true;
    }
}
