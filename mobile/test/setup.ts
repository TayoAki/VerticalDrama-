// Randomness is a boundary: jest-expo has no native ExpoCrypto, so install ids
// come from Node's Web Crypto in tests.
jest.mock('expo-crypto', () => ({
  randomUUID: () => crypto.randomUUID(),
}));

// RevenueCat's SDK is a boundary: screens get `createFakePurchases` instead.
// The real adapter still imports the SDK, whose ESM dependencies Jest can't
// load, so the module is stubbed out.
jest.mock('react-native-purchases', () => ({}));
