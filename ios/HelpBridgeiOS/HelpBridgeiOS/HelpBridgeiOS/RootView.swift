import SwiftUI

struct RootView: View {
    @Environment(AuthStore.self) private var authStore

    var body: some View {
        Group {
            if authStore.isAuthenticated {
                HelpRequestListView()
            } else if authStore.isLoading {
                ProgressView()
            } else {
                LoginView()
            }
        }
        .task {
            await authStore.restoreSession()
        }
    }
}
