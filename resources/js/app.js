

import Alpine from 'alpinejs';
import cvUpload from './cv-upload';

window.Alpine = Alpine;

Alpine.data('cvUpload', cvUpload);
Alpine.start();
