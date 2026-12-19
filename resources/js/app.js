import './bootstrap';

import Alpine from 'alpinejs';
import { registerMap } from './map';
import { registerDirections } from './directions';
import { registerQr } from './qr';
import { registerFinder } from './finder';
import { registerLocationPicker } from './location-picker';
import { startLive } from './live';

window.Alpine = Alpine;

registerMap(Alpine);
registerDirections(Alpine);
registerQr(Alpine);
registerFinder(Alpine);
registerLocationPicker(Alpine);
startLive();

Alpine.start();
