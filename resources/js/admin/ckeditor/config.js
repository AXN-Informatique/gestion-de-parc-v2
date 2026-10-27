//const fontColorConfig = require ('./font-colors-config');

ClassicEditor.defaultConfig = {
    toolbar: {
        items: [
            //'fontColor',
            'fontSize',
            '|',
            'bold',
            'italic',
            'link',
            'bulletedList',
            'numberedList',
            'alignment',
            '|',
            'outdent',
            'indent',
            '|',
            'blockQuote',
            'undo',
            'redo',
            'horizontalLine',
            'sourceEditing'
        ]
    },
    //fontColor : fontColorConfig,
    fontSize: {
        options: [
            'default',
            'huge',
            'big',
        ]
    },
    link: {
        decorators: {
            openInNewTab: {
                mode: 'manual',
                label: 'Open in a new tab',
                defaultValue: false,			// This option will be selected by default.
                attributes: {
                    target: '_blank',
                    rel: 'noopener noreferrer'
                }
            }
        }
    },
    alignment: {
        options: ['left', 'right', 'center', 'justify']
    },
    removePlugins: [],
    language: 'fr',
};

window.editorSeoConfig = {
    toolbar: {
        items: [
            'heading',
            '|',
            'bold',
            'italic',
            'link',
            'bulletedList',
            'numberedList',
            'alignment',
            '|',
            'outdent',
            'indent',
            '|',
            'blockQuote',
            'undo',
            'redo',
        ]
    },
    heading: {
        options: [
            { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
            { model: 'heading2', view: 'h2', title: 'Titre 2', class: 'ck-heading_heading2' },
            { model: 'heading3', view: 'h3', title: 'Titre 3', class: 'ck-heading_heading3' },
            { model: 'heading4', view: 'h4', title: 'Titre 4', class: 'ck-heading_heading4' }
        ]
    },
    link: {
        decorators: {
            openInNewTab: {
                mode: 'manual',
                label: 'Open in a new tab',
                defaultValue: false,			// This option will be selected by default.
                attributes: {
                    target: '_blank',
                    rel: 'noopener noreferrer'
                }
            }
        }
    },
    alignment: {
        options: ['left', 'right', 'center', 'justify']
    },
    removePlugins: [],
    language: 'fr',

};
