import EditorController from './controllers/editor-controller.js?ver=1.1.3';

jQuery(document).ready(function ($) {
    const controller = new EditorController();
    controller.init();
});
