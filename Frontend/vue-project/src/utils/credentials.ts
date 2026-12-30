export const looksLikeEmail = (value: string) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)

/** The same rules the API applies to a new password (see RegisterRequest). */
export const passwordRules = (value: string) => [
  { label: '8 characters', met: value.length >= 8 },
  { label: 'A letter', met: /\p{L}/u.test(value) },
  { label: 'A number', met: /\p{N}/u.test(value) },
]
