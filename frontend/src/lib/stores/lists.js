import { writable } from 'svelte/store';

export const pets = writable([]);
export const products = writable([]);
export const coupons = writable([]);
export const orders = writable([]);
export const modal = writable({ open: false, title: '', content: '' });
