import Link from 'next/link';

export default function NotFoundPage() {
  return <main style={{ minHeight: '60vh', display: 'grid', placeItems: 'center', textAlign: 'center' }}><div><p>404</p><h1>This page does not exist.</h1><Link href="/">Back home</Link></div></main>;
}
