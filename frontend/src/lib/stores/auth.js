import { writable } from 'svelte/store';

const storedUser = localStorage.getItem('entrelares_user');

export const auth = writable({
  token: localStorage.getItem('entrelares_token'),
  user: storedUser ? JSON.parse(storedUser) : null,
  loading: false,
});

export function setSession(token, user) {
  localStorage.setItem('entrelares_token', token);
  localStorage.setItem('entrelares_user', JSON.stringify(user));
  auth.set({ token, user, loading: false });
}

export function clearSession() {
  localStorage.removeItem('entrelares_token');
  localStorage.removeItem('entrelares_user');
  auth.set({ token: null, user: null, loading: false });
}

export function updateUser(user) {
  localStorage.setItem('entrelares_user', JSON.stringify(user));
  auth.update((state) => ({ ...state, user }));
}
