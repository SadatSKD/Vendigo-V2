import './bootstrap';

import Alpine from 'alpinejs';
import { registerMap } from './map';
import { registerDirections } from './directions';
import { startLive } from './live';

window.Alpine = Alpine;

registerMap(Alpine);
registerDirections(Alpine);
startLive();

Alpine.start();
