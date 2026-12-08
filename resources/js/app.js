import './bootstrap';
import Alpine from 'alpinejs';
import { registrarStoreCarrito } from './cart';

window.Alpine = Alpine;

registrarStoreCarrito(Alpine);

Alpine.start();
