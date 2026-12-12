import './bootstrap';

import Alpine from 'alpinejs';
import { registerMap } from './map';
import { registerDirections } from './directions';

window.Alpine = Alpine;

registerMap(Alpine);
registerDirections(Alpine);

Alpine.start();
