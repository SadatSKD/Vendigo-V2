import './bootstrap';

import Alpine from 'alpinejs';
import { registerMap } from './map';
import { registerDirections } from './directions';
import { registerQr } from './qr';
import { startLive } from './live';

window.Alpine = Alpine;

registerMap(Alpine);
registerDirections(Alpine);
registerQr(Alpine);
startLive();

Alpine.start();
