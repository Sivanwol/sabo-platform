import { Server, Socket } from 'socket.io';
import { NextApiRequest, NextApiResponse } from 'next';

// Extend the response type to include socket.server
interface SocketServer extends NextApiResponse {
    socket: {
        server: any & { io?: Server };
    };
}

const ioHandler = (req: NextApiRequest, res: SocketServer) => {
    if (!res.socket.server.io) {
        console.log('Starting Socket.IO server');

        const io = new Server(res.socket.server, {
            path: '/api/socket',
            addTrailingSlash: false,
        });

        io.on('connection', (socket: Socket) => {
            console.log('New client connected:', socket.id);

            socket.on('message', (data: string) => {
                console.log('Message received:', data);
                io.emit('message', data);
            });

            socket.on('disconnect', () => {
                console.log('Client disconnected:', socket.id);
            });
        });

        res.socket.server.io = io;
    }

    res.end();
};

export const GET = ioHandler;
export const POST = ioHandler;