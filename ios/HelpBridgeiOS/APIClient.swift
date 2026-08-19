import Foundation

enum APIError: LocalizedError {
    case invalidResponse
    case requestFailed(Int)
    case missingToken

    var errorDescription: String? {
        switch self {
        case .invalidResponse:
            return "The server returned an invalid response."
        case .requestFailed(let statusCode):
            return "Request failed with status code \(statusCode)."
        case .missingToken:
            return "Please log in again."
        }
    }
}

struct APIClient {
    var baseURL = URL(string: "http://127.0.0.1:8080/api")!
    var token: String?

    private let decoder: JSONDecoder = {
        let decoder = JSONDecoder()
        decoder.dateDecodingStrategy = .custom { decoder in
            let container = try decoder.singleValueContainer()
            let value = try container.decode(String.self)

            if let date = ISO8601DateFormatter.api.date(from: value) {
                return date
            }

            if let date = DateFormatter.laravel.date(from: value) {
                return date
            }

            throw DecodingError.dataCorruptedError(in: container, debugDescription: "Invalid date: \(value)")
        }
        return decoder
    }()

    private let encoder: JSONEncoder = {
        let encoder = JSONEncoder()
        encoder.dateEncodingStrategy = .formatted(.laravel)
        return encoder
    }()

    func login(email: String, password: String) async throws -> LoginResponse {
        try await send("login", method: "POST", body: [
            "email": email,
            "password": password,
        ])
    }

    func me() async throws -> CurrentUserResponse {
        try await send("me")
    }

    func logout() async throws {
        let _: EmptyResponse = try await send("logout", method: "POST")
    }

    func helpRequests() async throws -> [HelpRequest] {
        let envelope: PaginatedAPIEnvelope<HelpRequest> = try await send("help-requests")
        return envelope.data
    }

    func helpRequest(id: HelpRequest.ID) async throws -> HelpRequest {
        let envelope: APIEnvelope<HelpRequest> = try await send("help-requests/\(id)")
        return envelope.data
    }

    func createHelpRequest(_ draft: HelpRequestDraft) async throws -> HelpRequest {
        let envelope: APIEnvelope<HelpRequest> = try await send("help-requests", method: "POST", body: draft)
        return envelope.data
    }

    private func send<Response: Decodable, Body: Encodable>(
        _ path: String,
        method: String = "GET",
        body: Body? = Optional<String>.none
    ) async throws -> Response {
        var request = URLRequest(url: baseURL.appending(path: path))
        request.httpMethod = method
        request.setValue("application/json", forHTTPHeaderField: "Accept")

        if let token {
            request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }

        if let body {
            request.setValue("application/json", forHTTPHeaderField: "Content-Type")
            request.httpBody = try encoder.encode(body)
        }

        let (data, response) = try await URLSession.shared.data(for: request)

        guard let httpResponse = response as? HTTPURLResponse else {
            throw APIError.invalidResponse
        }

        guard (200..<300).contains(httpResponse.statusCode) else {
            throw APIError.requestFailed(httpResponse.statusCode)
        }

        if Response.self == EmptyResponse.self {
            return EmptyResponse() as! Response
        }

        return try decoder.decode(Response.self, from: data)
    }
}

struct EmptyResponse: Decodable {}

private extension ISO8601DateFormatter {
    static let api: ISO8601DateFormatter = {
        let formatter = ISO8601DateFormatter()
        formatter.formatOptions = [.withInternetDateTime, .withFractionalSeconds]
        return formatter
    }()
}

private extension DateFormatter {
    static let laravel: DateFormatter = {
        let formatter = DateFormatter()
        formatter.locale = Locale(identifier: "en_US_POSIX")
        formatter.timeZone = TimeZone(secondsFromGMT: 0)
        formatter.dateFormat = "yyyy-MM-dd HH:mm:ss"
        return formatter
    }()
}
