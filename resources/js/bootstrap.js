import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Real-time: Laravel Echo talking to Reverb (see resources/js/echo.js).
import './echo';
