import { writable } from 'svelte/store';

export const petFilters = writable({ species: '' });
export const productFilters = writable({ search: '', category: '' });
