import Foundation

@MainActor
final class AuthStore: ObservableObject {
    private let tokenKey = "helpbridge.apiToken"

    @Published var user: HBUser?
    @Published var token: String?
    @Published var isLoading = false
    @Published var errorMessage: String?

    var isAuthenticated: Bool {
        token != nil && user != nil
    }

    init() {
        token = UserDefaults.standard.string(forKey: tokenKey)
    }

    var client: APIClient {
        APIClient(token: token)
    }

    func restoreSession() async {
        guard token != nil, user == nil else {
            return
        }

        isLoading = true
        defer { isLoading = false }

        do {
            user = try await client.me().user
        } catch {
            signOutLocally()
        }
    }

    func login(email: String, password: String) async {
        isLoading = true
        errorMessage = nil
        defer { isLoading = false }

        do {
            let response = try await APIClient().login(email: email, password: password)
            token = response.accessToken
            user = response.user
            UserDefaults.standard.set(response.accessToken, forKey: tokenKey)
        } catch {
            errorMessage = error.localizedDescription
        }
    }

    func logout() async {
        if token != nil {
            try? await client.logout()
        }

        signOutLocally()
    }

    private func signOutLocally() {
        token = nil
        user = nil
        UserDefaults.standard.removeObject(forKey: tokenKey)
    }
}
