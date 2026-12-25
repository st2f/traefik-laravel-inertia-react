import '@testing-library/jest-dom';
import { vi } from 'vitest';

vi.stubGlobal('route', (name?: string, params?: Record<string, unknown>) => {
  if (!name) {
    return {
      current: (currentName?: string) =>
        currentName === undefined ? 'dashboard' : currentName === 'dashboard',
    };
  }

  const query = params && Object.keys(params).length
    ? '?' + Object.entries(params).map(([key, value]) => `${key}=${value}`).join('&')
    : '';

  return `http://localhost/${name}${query}`;
});
