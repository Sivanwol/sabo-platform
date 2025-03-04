// apps/backoffice/src/logger.ts
import { LoggerProvider } from '@repo/logger';
import { join } from 'path';
import { mkdirSync } from 'fs';
import * as winston from 'winston';

// Create logs directory if using file transport
const logsDir = join(process.cwd(), 'logs');
try {
    mkdirSync(logsDir, { recursive: true });
} catch (error) {
    console.error('Failed to create logs directory:', error);
}

// Configure transports
const transports = [
    new winston.transports.File({
        filename: join(logsDir, `app-${new Date().toISOString().split('T')[0]}.log`),
    }),
    new winston.transports.Console(),
];

// Initialize the logger
const provider = new LoggerProvider({
    transports,
    // otlpEndpoint: process.env.OTLP_ENDPOINT,
    // serviceName: process.env.SERVICE_NAME,
});
provider.initialize();