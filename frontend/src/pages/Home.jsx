import { useState } from "react";
import { Link, useNavigate } from "react-router";
import { MapPin, Search, UserCheck, UserPlus } from "lucide-react";

const steps = [
  {
    icon: UserPlus,
    title: "Create your account",
    text: "Register as a job seeker or an employer in a minute.",
  },
  {
    icon: Search,
    title: "Find or post jobs",
    text: "Search thousands of vacancies, or publish your own and reach candidates.",
  },
  {
    icon: UserCheck,
    title: "Apply and get hired",
    text: "Apply with your resume, track every application and hear back quickly.",
  },
];

export default function Home() {
  const navigate = useNavigate();
  const [keyword, setKeyword] = useState("");
  const [place, setPlace] = useState("");

  const handleSearch = (event) => {
    event.preventDefault();
    const params = new URLSearchParams();
    if (keyword.trim()) params.set("keyword", keyword.trim());
    if (place.trim()) params.set("location", place.trim());
    navigate(`/jobs?${params.toString()}`);
  };

  return (
    <>
      {/* Hero */}
      <section className="bg-blue-900">
        <div className="mx-auto max-w-[1200px] px-4 py-16 sm:px-6 md:py-24 lg:px-8">
          <h1 className="max-w-2xl text-[32px] leading-10 font-bold text-white sm:text-[40px] sm:leading-[48px]">
            Find the job that fits your life
          </h1>
          <p className="mt-4 max-w-xl text-base text-blue-100">
            Search open positions from verified companies and apply in a few
            clicks.
          </p>

          <form
            onSubmit={handleSearch}
            className="mt-8 flex flex-col gap-3 rounded-2xl bg-white p-3 shadow-lg md:flex-row"
          >
            <div className="relative flex-1">
              <label htmlFor="home-keyword" className="sr-only">
                Job title or keyword
              </label>
              <Search
                size={20}
                aria-hidden="true"
                className="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-slate-500"
              />
              <input
                id="home-keyword"
                type="text"
                value={keyword}
                onChange={(event) => setKeyword(event.target.value)}
                placeholder="Job title or keyword"
                className="h-12 w-full rounded-xl border border-slate-500 pr-4 pl-12 text-base text-slate-900 placeholder:text-slate-500 focus:border-blue-600 focus:outline-2 focus:outline-blue-600"
              />
            </div>

            <div className="relative flex-1">
              <label htmlFor="home-location" className="sr-only">
                Location
              </label>
              <MapPin
                size={20}
                aria-hidden="true"
                className="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-slate-500"
              />
              <input
                id="home-location"
                type="text"
                value={place}
                onChange={(event) => setPlace(event.target.value)}
                placeholder="City or location"
                className="h-12 w-full rounded-xl border border-slate-500 pr-4 pl-12 text-base text-slate-900 placeholder:text-slate-500 focus:border-blue-600 focus:outline-2 focus:outline-blue-600"
              />
            </div>

            <button
              type="submit"
              className="h-12 rounded-xl bg-blue-600 px-8 text-base font-semibold text-white transition-colors hover:bg-blue-700"
            >
              Search
            </button>
          </form>
        </div>
      </section>

      {/* How it works */}
      <section className="mx-auto max-w-[1200px] px-4 py-16 sm:px-6 lg:px-8">
        <h2 className="text-2xl font-semibold text-slate-900">
          How JobConnect works
        </h2>
        <div className="mt-8 grid gap-6 md:grid-cols-3">
          {steps.map((step) => {
            const Icon = step.icon;
            return (
              <article
                key={step.title}
                className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
              >
                <span className="flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                  <Icon size={24} aria-hidden="true" />
                </span>
                <h3 className="mt-4 text-lg font-semibold text-slate-900">
                  {step.title}
                </h3>
                <p className="mt-2 text-sm leading-6 text-slate-600">
                  {step.text}
                </p>
              </article>
            );
          })}
        </div>
      </section>

      {/* Employer call to action */}
      <section className="bg-blue-50">
        <div className="mx-auto flex max-w-[1200px] flex-col items-start justify-between gap-6 px-4 py-12 sm:px-6 md:flex-row md:items-center lg:px-8">
          <div>
            <h2 className="text-2xl font-semibold text-slate-900">
              Hiring? Reach the right candidates
            </h2>
            <p className="mt-2 text-slate-600">
              Create your company profile and post your first job today.
            </p>
          </div>
          <Link
            to="/register"
            className="inline-flex h-12 items-center rounded-xl bg-blue-600 px-8 font-semibold text-white transition-colors hover:bg-blue-700"
          >
            Post a job
          </Link>
        </div>
      </section>
    </>
  );
}
