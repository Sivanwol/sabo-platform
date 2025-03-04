import { Server, Socket as IOSocket } from 'socket.io';
import { NextApiResponse } from 'next';
import { auth } from '@repo/utils';
import { Server as HTTPServer } from 'http';
import { logger } from '@repo/logger';

// Define the message interface
export interface Message {
    data: any;
    type: 'public' | 'secure';
    userId?: string;
    username?: string;
    timestamp: string;
}

// Custom type for user data
export interface SocketUserData {
    id: string;
    name?: string;
    email?: string;
    role?: string;
}

// Define response type with socket.io server
interface SocketServer {
    socket: {
        server: HTTPServer & { io?: Server };
    };
}

// Type for API response with socket server
type SocketApiResponse = NextApiResponse & SocketServer;
export const initializeSocket = async (res: SocketApiResponse) => {
    let io: Server | undefined;

    export const initializeSocket = async (res: SocketServer) => {
        if (!io && !res.socket.server.io) {
            console.log('Initializing Socket.IO server');
            io = new Server(res.socket.server, {
                path: '/api/socket',
                addTrailingSlash: false,
            });

            io.on('connection', async (socket: IOSocket) => {
                const sessionToken = socket.handshake.auth.token;
                logger.info('Client connected:', { sid: socket.id, auth: !!sessionToken });
                if (sessionToken) {
                    try {
                        const session = await auth.api.getSession({ sessionToken });
                        if (session?.user) {
                            socket.data = { user: session.user };
                            console.log('Authenticated client connected:', socket.id, session.user.id);
                        }
                    } catch (error) {
                        console.error('Authentication error:', error);
                    }
                } else {
                    console.log('Unauthenticated client connected:', socket.id);
                }

                socket.on('preauth', (data: { data: any, source: string, destination: string, type: 'public' | 'secure' }) => {
                    const message: Message = {
                        data: data.data,
                        type: data.type,
                        timestamp: new Date().toISOString(),
                    };
                    if (data.type === 'secure') {
                        if (!socket.data.user) {
                            socket.emit('error', { message: 'Authentication required for private messages' });
                            return;
                        }
                        message.userId = socket.data.user.id;
                        message.username = socket.data.user.name;
                    }
                    logger.info(`perauth message,  type: ${data.type}, source: ${data.source}, destination: ${data.destination}`);
                    io?.emit('message', message);
                });

                socket.on('disconnect', () => {
                    console.log('Client disconnected:', socket.id);
                });
            });

            res.socket.server.io = io;
        }

        return io;
    };

    export const getSocket = () => io;

    // Augment the Socket.IO types
    declare module 'socket.io' {
        interface SocketData {
            user?: SocketUserData;
        }
    }