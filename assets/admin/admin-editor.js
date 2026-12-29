// Éditeur riche de l'admin : CKEditor 5, licence GPL, servi depuis public/vendor/ckeditor5

// deux photos verticales côte à côte (icône du bouton)
const DUO_ICON = '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M2 3h7v11H2zm1.5 1.5v8h4v-8zM11 3h7v11h-7zm1.5 1.5v8h4v-8zM2 16h7v1.5H2zm9 0h7v1.5h-7z"/></svg>';

// <figure> collée sans la classe « image » (maquette ChatGPT, code source) : l'éditeur ne la reconnaîtrait pas
// comme une photo et sa <figcaption> deviendrait un simple paragraphe. On ajoute la classe avant la conversion.
function recognizeFigures(editor) {
    const isImage = (node) => node.is('element', 'img')
        || (node.is('element') && ['a', 'picture'].includes(node.name) && [...node.getChildren()].some(isImage));

    editor.data.upcastDispatcher.on('viewCleanup', (event, view) => {
        const writer = new window.CKEDITOR.ViewUpcastWriter(view.document);
        for (const item of writer.createRangeIn(view).getItems()) {
            if (item.is('element', 'figure') && !item.hasClass('image') && [...item.getChildren()].filter(isImage).length === 1) {
                writer.addClass('image', item);
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const {
        ClassicEditor, Essentials, Paragraph, Heading, Bold, Italic, Underline, Strikethrough,
        Link, AutoLink, List, BlockQuote, HorizontalLine, Alignment, RemoveFormat, PasteFromOffice,
        Image, ImageCaption, ImageStyle, ImageToolbar, ImageUpload, ImageResize, ImageInsert,
        ImageTextAlternative, AutoImage, LinkImage, SimpleUploadAdapter, MediaEmbed,
        Table, TableToolbar, SourceEditing,
    } = window.CKEDITOR;

    document.querySelectorAll('textarea.js-rich-editor').forEach((textarea) => {
        ClassicEditor.create(textarea, {
            licenseKey: 'GPL',
            language: 'fr',
            translations: [window.CKEDITOR_TRANSLATIONS],
            plugins: [
                Essentials, Paragraph, Heading, Bold, Italic, Underline, Strikethrough,
                Link, AutoLink, List, BlockQuote, HorizontalLine, Alignment, RemoveFormat, PasteFromOffice,
                Image, ImageCaption, ImageStyle, ImageToolbar, ImageUpload, ImageResize, ImageInsert,
                ImageTextAlternative, AutoImage, LinkImage, SimpleUploadAdapter, MediaEmbed,
                Table, TableToolbar, SourceEditing,
            ],
            extraPlugins: [recognizeFigures],
            toolbar: {
                items: [
                    'heading', '|', 'bold', 'italic', 'underline', 'strikethrough', 'removeFormat', '|',
                    'link', 'insertImage', 'mediaEmbed', 'blockQuote', 'insertTable', 'horizontalLine', '|',
                    'bulletedList', 'numberedList', 'alignment', '|',
                    'undo', 'redo', 'sourceEditing',
                ],
                shouldNotGroupWhenFull: true,
            },
            // le titre de la page est déjà le h1 : intertitres en h2 / h3 / h4
            heading: {
                options: [
                    { model: 'paragraph', title: 'Paragraphe', class: 'ck-heading_paragraph' },
                    // upcastAlso : les <h1> des anciens articles (CKEditor 4) deviennent des titres h2
                    { model: 'heading2', view: 'h2', title: 'Titre (H2)', class: 'ck-heading_heading2', upcastAlso: ['h1'] },
                    { model: 'heading3', view: 'h3', title: 'Sous-titre (H3)', class: 'ck-heading_heading3' },
                    { model: 'heading4', view: 'h4', title: 'Petit titre (H4)', class: 'ck-heading_heading4', upcastAlso: ['h5', 'h6'] },
                ],
            },
            image: {
                insert: { integrations: ['upload', 'url'] },
                styles: {
                    options: [
                        // styles par défaut de CKEditor : en retirer un effacerait sa classe des textes existants
                        'inline', 'alignLeft', 'alignRight', 'alignCenter', 'alignBlockLeft', 'alignBlockRight', 'block', 'side',
                        // mise en page dans le mixin ck-images (_variables.scss)
                        { name: 'duo', title: 'Côte à côte (à activer sur les deux photos)', icon: DUO_ICON, modelElements: ['imageBlock'], className: 'image-style-duo' },
                    ],
                },
                toolbar: [
                    'imageStyle:inline', 'imageStyle:alignLeft', 'imageStyle:alignRight', 'imageStyle:block', 'imageStyle:duo', '|',
                    'toggleImageCaption', 'imageTextAlternative', 'linkImage',
                ],
                resizeUnit: '%',
            },
            link: {
                defaultProtocol: 'https://',
                decorators: {
                    openInNewTab: {
                        mode: 'manual',
                        label: 'Ouvrir dans un nouvel onglet',
                        attributes: { target: '_blank', rel: 'noopener' },
                    },
                },
            },
            table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'] },
            mediaEmbed: { previewsInData: true },
            simpleUpload: {
                uploadUrl: textarea.dataset.uploadUrl,
                headers: { 'X-CSRF-Token': textarea.dataset.uploadToken },
            },
        }).then((editor) => {
            // instance accessible depuis le textarea (bouton « Traduire en anglais », admin-translate.js)
            textarea.ckeditor = editor;
        }).catch((error) => console.error(error));
    });
});
