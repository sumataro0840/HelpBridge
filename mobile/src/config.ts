import { Platform } from 'react-native';

const localApiUrl = Platform.select({
  android: 'http://10.0.2.2:8080/api',
  default: 'http://127.0.0.1:8080/api',
});

export const API_BASE_URL = (
  process.env.EXPO_PUBLIC_API_URL?.trim() || localApiUrl || 'http://127.0.0.1:8080/api'
).replace(/\/$/, '');

export const DEVICE_NAME = `HelpBridge Expo (${Platform.OS})`;
