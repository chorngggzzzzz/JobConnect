import { Link } from "react-router";

export default function NotFound() {
  return (
    <section className="mx-auto flex max-w-[1200px] flex-col items-center px-4 py-24 text-center sm:px-6 lg:px-8">
      <p className="text-sm font-semibold text-blue-600">404</p>
      <h1 className="mt-2 text-[28px] leading-9 font-bold text-slate-900">
        Page not found
      </h1>
      <p className="mt-3 max-w-md text-slate-600">
        The page you are looking for does not exist or has not been built yet.
      </p>
      <Link
        to="/"
        className="mt-8 inline-flex h-11 items-center rounded-xl bg-blue-600 px-6 text-sm font-semibold text-white transition-colors hover:bg-blue-700"
      >
        Back to home
      </Link>
    </section>
  );
}
