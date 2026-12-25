// resources/js/setupTests.ts
import '@testing-library/jest-dom';

// -----------------------------
// Mock global route() helper (Ziggy)
// -----------------------------
global.route = (name?: string, params?: Record<string, never>) => {
  const baseUrl = 'http://localhost';

  // If calling route() with no name, return object with .current()
  if (!name) {
    return {
      current: (currentName: string) => currentName === 'dashboard',
    };
  }

  // Build URL with query params if any
  const paramStr =
    params && Object.keys(params).length
      ? '?' + Object.entries(params).map(([k, v]) => `${k}=${v}`).join('&')
      : '';

  return `${baseUrl}/${name}${paramStr}`;
};

// -----------------------------
// Mock authenticated user for AuthenticatedLayout
// -----------------------------
global.auth = {
  user: {
    id: 1,
    name: 'Test User',
    email: 'test@example.com',
  },
};
