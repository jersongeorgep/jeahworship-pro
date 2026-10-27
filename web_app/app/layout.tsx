import type { Metadata } from 'next';
import './globals.css';
import './shop.css';

export const metadata: Metadata = {
  title: 'Jeah Worship | Lyrics & Hymns Platform',
  description: 'A comprehensive collection of Pentecostal hymns and lyrics in Malayalam, English, Hindi, Tamil, and more.',
};

export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html lang="en">
      <body suppressHydrationWarning>
        {children}
      </body>
    </html>
  );
}
