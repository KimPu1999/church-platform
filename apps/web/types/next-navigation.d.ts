import 'next/navigation';

declare module 'next/navigation' {
  function useParams<T extends Record<string, string | string[]> = Record<string, string | string[]>>(): T;
  function usePathname(): string;
}
