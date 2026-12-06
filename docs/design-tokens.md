# TaxiTera Design Tokens

## Mobile Palette

| Token | Color | Primary Use |
|---|---|---|
| Primary Deep Navy | `#1B365D` | Headers, borders, main text |
| Primary Blue | `#005A9C` | Primary buttons and active states |
| Map/Cyan Accent | `#60C1E5` | Map paths, active highlights |
| Soft Cyan | `#A0E0EF` | Subtle highlights and focus states |
| Canvas | `#FFFFFF` | Page backgrounds |
| Soft Surface | `#E8EEF3` | Cards, sheets, inputs |

## Typography

- Sans-serif font family with Amharic coverage.
- Body: 16 px.
- Labels/buttons: 14 px.
- Helper text: 12 px.

## Shape and Spacing

- Touch targets: at least 44-48 px.
- Card/input radius: 12-16 px.
- Bottom-sheet radius: 24 px.
- Preserve sufficient text contrast and spacing for transport names and fares.

## Shared Interaction States

Every screen should provide:

- Loading state
- Empty state
- API error state
- Validation state
- Success state

## Mobile Navigation

Use a persistent four-tab bottom navigation:

1. Home
2. Explore
3. Saved
4. Profile

## Map

- Use OpenStreetMap tiles through `flutter_map`.
- Render station pins independently from route coordinates.
- Render ordered route points as a polyline only when points exist.
- Coordinates remain provider-independent in MySQL.
