import { writable } from 'svelte/store';

export const cart = writable({ items: [], subtotal: 0, drawerOpen: false });

export function setCart(data) {
  cart.set({ ...data, drawerOpen: false });
}

export function toggleCart(open) {
  cart.update((state) => ({ ...state, drawerOpen: typeof open === 'boolean' ? open : !state.drawerOpen }));
}
