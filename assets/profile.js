import { Application } from '@hotwired/stimulus';
import EditableFieldController from './controllers/editable_field_controller.js';
import ProfileFormController from './controllers/profile_form_controller.js';

const application = Application.start();
application.register('editable-field', EditableFieldController);
application.register('profile-form', ProfileFormController);
