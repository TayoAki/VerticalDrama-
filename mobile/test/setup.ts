// Randomness is a boundary: jest-expo has no native ExpoCrypto, so install ids
// come from Node's Web Crypto in tests.
jest.mock('expo-crypto', () => ({
  randomUUID: () => crypto.randomUUID(),
}));
