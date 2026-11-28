import type { screen } from '@testing-library/react-native';

type Element = ReturnType<typeof screen.getAllByRole>[number];

/**
 * Asserts that these elements are, in this order, the ones a screen reader
 * announces with these names.
 */
export function expectAccessibleNames(elements: Element[], names: string[]): void {
  expect(elements).toHaveLength(names.length);
  elements.forEach((element, index) => expect(element).toHaveAccessibleName(names[index]));
}
