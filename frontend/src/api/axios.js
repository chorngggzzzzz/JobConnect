import axios from "axios";

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL ?? "http://localhost:8000/api",
  headers: { Accept: "application/json" },
  timeout: 15000,
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status ?? null;
    const data = error.response?.data;

    let message = "Something went wrong. Please try again.";
    if (data?.message) {
      message = data.message;
    } else if (!error.response) {
      message = "Cannot reach the server. Please check your connection.";
    }

    const apiError = new Error(message);
    apiError.status = status;
    apiError.errors = data?.errors ?? {};
    return Promise.reject(apiError);
  },
);

export default api;
