import { Application } from '@hotwired/stimulus';
import PasswordCodeController from './controllers/password_code_controller.js';

const application = Application.start();
application.register('password-code', PasswordCodeController);
