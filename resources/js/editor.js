// Quill rich text editor, loaded only on the quotation and schedule forms:
//   @push('scripts') @vite('resources/js/editor.js') @endpush
// Its styles stay in app.scss, which also themes the editor.
import Quill from 'quill';

window.Quill = Quill;
