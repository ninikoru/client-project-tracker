import Alpine from 'alpinejs';
import { projectTracker } from './project-tracker';

window.Alpine = Alpine;
Alpine.data('projectTracker', projectTracker);
Alpine.start();
