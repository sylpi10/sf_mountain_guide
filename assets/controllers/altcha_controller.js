/* stimulusFetch: 'lazy' */
import { Controller } from '@hotwired/stimulus';
// widget captcha <altcha-widget> (preuve de travail calculée par le navigateur) ;
// chargé seulement sur les pages qui ont un formulaire protégé, grâce au « lazy » ci-dessus
import 'altcha';
import 'altcha/i18n/fr-fr';

export default class extends Controller {}
