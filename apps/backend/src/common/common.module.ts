import { Module } from '@nestjs/common';
import { PrismaService } from './prisma.service';
import { ClerkStrategy } from './clerk.strategy';
import { ClerkClientProvider } from './providers/clerk-client.provider';

@Module({
  controllers: [],
  providers: [PrismaService, ClerkStrategy, ClerkClientProvider],
})
export class CommonModule { }
