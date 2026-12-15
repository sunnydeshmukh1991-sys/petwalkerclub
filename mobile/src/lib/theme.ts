export const C = {
  sun: '#ffd34d',
  sun2: '#ffe58a',
  ink: '#1d1a2f',
  ink2: '#33305a',
  coral: '#ff5a36',
  pink: '#ff7b9c',
  mint: '#5bbf6a',
  sky: '#7cc6ff',
  lilac: '#b9a6ff',
  cream: '#fff7e0',
  white: '#ffffff',
  muted: '#5c5873',
};

export const F = {
  display: 'Fredoka_700Bold',
  displayMed: 'Fredoka_600SemiBold',
  body: 'Nunito_400Regular',
  bodyBold: 'Nunito_700Bold',
  bodyHeavy: 'Nunito_800ExtraBold',
};

export const statusColors: Record<string, [string, string]> = {
  pending_payment: ['#f4efe6', C.ink],
  searching: [C.sun2, C.ink],
  accepted: [C.sky, C.ink],
  ongoing: [C.lilac, C.ink],
  completed: [C.mint, C.white],
  cancelled: [C.pink, C.ink],
  pending: [C.sun2, C.ink],
  approved: [C.mint, C.white],
  rejected: [C.pink, C.ink],
  incomplete: ['#f4efe6', C.ink],
};
