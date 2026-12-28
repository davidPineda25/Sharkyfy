interface Wave {
  from: string
  to: string
  cycles: number
  height: number
  level: number
  phase: number
  seconds: number
  /** Without the soft shadow on the layer behind. */
  flat?: boolean
}

export type WaveSet = 'far' | 'near' | 'intoDeep' | 'intoWhite' | 'shore' | 'tile'

/** Heights and levels are in the 0 to 400 space of the drawing, where 0 is the top. */
export const WAVES: Record<WaveSet, Wave[]> = {
  far: [
    { from: '#117587', to: '#0b6276', cycles: 1, height: 95, level: 170, phase: 0.4, seconds: 120 },
    { from: '#178a8d', to: '#0f7280', cycles: 2, height: 62, level: 265, phase: 2.2, seconds: 90 },
  ],
  near: [
    { from: '#23aea7', to: '#1b9a98', cycles: 2, height: 58, level: 110, phase: 5.6, seconds: 64 },
    { from: '#2dc9b5', to: '#25b5a9', cycles: 2, height: 44, level: 190, phase: 3.6, seconds: 48 },
    { from: '#3cf8d5', to: '#31dfc2', cycles: 3, height: 32, level: 275, phase: 1.5, seconds: 38 },
    { from: '#ffffff', to: '#ffffff', cycles: 2, height: 18, level: 362, phase: 4.4, seconds: 56 },
  ],
  intoDeep: [
    { from: '#3cf8d5', to: '#3cf8d5', cycles: 2, height: 48, level: 120, phase: 1.2, seconds: 60 },
    { from: '#23aea7', to: '#23aea7', cycles: 2, height: 46, level: 205, phase: 3.1, seconds: 48 },
    { from: '#06526a', to: '#06526a', cycles: 1, height: 40, level: 300, phase: 0.3, seconds: 70 },
  ],
  intoWhite: [
    { from: '#178a8d', to: '#178a8d', cycles: 2, height: 48, level: 110, phase: 2.6, seconds: 60 },
    { from: '#2dc9b5', to: '#2dc9b5', cycles: 2, height: 44, level: 205, phase: 0.8, seconds: 48 },
    { from: '#ffffff', to: '#ffffff', cycles: 1, height: 38, level: 305, phase: 3.9, seconds: 70 },
  ],
  shore: [
    { from: '#a9ece0', to: '#8fe3d6', cycles: 1, height: 58, level: 150, phase: 0.6, seconds: 90, flat: true },
    { from: '#6fdccd', to: '#56cfc1', cycles: 2, height: 44, level: 250, phase: 2.8, seconds: 70, flat: true },
  ],
  tile: [
    { from: '#ffffff66', to: '#ffffff33', cycles: 2, height: 50, level: 170, phase: 0.6, seconds: 60, flat: true },
    { from: '#ffffff80', to: '#ffffff4d', cycles: 2, height: 44, level: 270, phase: 2.9, seconds: 44, flat: true },
  ],
}
