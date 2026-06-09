import NextAuth from 'next-auth';
import CredentialsProvider from 'next-auth/providers/credentials';
import bcrypt from 'bcryptjs';
import { getUserByUsernameOrEmail, updateUser, getOfficerByUserId, getRoleById } from './firestore';

export const {
  handlers: { GET, POST },
  auth,
  signIn,
  signOut,
} = NextAuth({
  providers: [
    CredentialsProvider({
      name: 'credentials',
      credentials: {
        username: { label: 'Username', type: 'text' },
        password: { label: 'Password', type: 'password' },
      },
      async authorize(credentials) {
        if (!credentials?.username || !credentials?.password) {
          throw new Error('Username and password are required');
        }

        const user = await getUserByUsernameOrEmail(credentials.username as string);

        if (!user) {
          throw new Error('User not found');
        }

        if (!user.isActive) {
          throw new Error('Account is deactivated');
        }

        if (user.accountStatus !== 'approved') {
          throw new Error('Account is pending approval');
        }

        const isPasswordValid = await bcrypt.compare(
          credentials.password as string,
          user.password
        );

        if (!isPasswordValid) {
          throw new Error('Invalid password');
        }

        // Update last login
        await updateUser(user.id, { lastLogin: new Date() });

        // Get role info
        const role = user.roleId ? await getRoleById(user.roleId) : null;
        
        // Get officer info if exists
        const officer = await getOfficerByUserId(user.id);

        return {
          id: user.id,
          name: user.fullName,
          email: user.email,
          username: user.username,
          role: role?.name || 'citizen',
          roleId: user.roleId,
          officerId: officer?.id,
          badgeNumber: officer?.badgeNumber,
        };
      },
    }),
  ],
  session: {
    strategy: 'jwt',
    maxAge: 8 * 60 * 60, // 8 hours
  },
  callbacks: {
    async jwt({ token, user }) {
      if (user) {
        token.id = user.id;
        token.username = (user as any).username;
        token.role = (user as any).role;
        token.roleId = (user as any).roleId;
        token.officerId = (user as any).officerId;
        token.badgeNumber = (user as any).badgeNumber;
      }
      return token;
    },
    async session({ session, token }) {
      if (session.user) {
        (session.user as any).id = token.id;
        (session.user as any).username = token.username;
        (session.user as any).role = token.role;
        (session.user as any).roleId = token.roleId;
        (session.user as any).officerId = token.officerId;
        (session.user as any).badgeNumber = token.badgeNumber;
      }
      return session;
    },
  },
  pages: {
    signIn: '/login',
    error: '/login',
  },
  secret: process.env.NEXTAUTH_SECRET,
});