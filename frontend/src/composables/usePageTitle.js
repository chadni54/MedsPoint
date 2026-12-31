export function usePageTitle(title) {
  const baseTitle = import.meta.env.VITE_APP_NAME || 'MedsPoint';
  document.title = title ? `${title} · ${baseTitle}` : baseTitle;
}
