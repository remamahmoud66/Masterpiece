import { execFileSync } from 'node:child_process';
import { env } from './env.js';

// A fresh copy of the demo shop before every run.
export default function globalSetup() {
  execFileSync('php', ['e2e/prepare-database.php'], { env, stdio: 'inherit' });
}
