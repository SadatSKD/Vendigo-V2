import './bootstrap';

import Alpine from 'alpinejs';
import { registerMap } from './map';
import { registerDirections } from './directions';
import { registerQr } from './qr';
import { registerFinder } from './finder';
import { registerLocationPicker } from './location-picker';
import { registerQr } from './qr';
import { startLive } from './live';

window.Alpine = Alpine;

registerMap(Alpine);
registerDirections(Alpine);
registerQr(Alpine);
registerFinder(Alpine);
registerLocationPicker(Alpine);
registerQr(Alpine);
startLive();

Alpine.start();
