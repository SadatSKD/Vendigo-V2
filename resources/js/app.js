import './bootstrap';

import Alpine from 'alpinejs';
import { registerMap } from './map';

window.Alpine = Alpine;

registerMap(Alpine);

Alpine.start();
