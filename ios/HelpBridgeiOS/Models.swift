import Foundation

struct APIEnvelope<Value: Decodable>: Decodable {
    let data: Value
}

struct PaginatedAPIEnvelope<Value: Decodable>: Decodable {
    let data: [Value]
}

struct LoginResponse: Decodable {
    let tokenType: String
    let accessToken: String
    let user: HBUser

    enum CodingKeys: String, CodingKey {
        case tokenType = "token_type"
        case accessToken = "access_token"
        case user
    }
}

struct CurrentUserResponse: Decodable {
    let user: HBUser
}

struct HBUser: Identifiable, Decodable, Hashable {
    let id: Int
    let uid: String?
    let name: String
    let email: String?
    let role: String?
    let preferredLocale: String?
    let residencePrefecture: String?
    let languages: [String]
    let bio: String?

    enum CodingKeys: String, CodingKey {
        case id
        case uid
        case name
        case email
        case role
        case preferredLocale = "preferred_locale"
        case residencePrefecture = "residence_prefecture"
        case languages
        case bio
    }
}

struct HelpRequest: Identifiable, Decodable, Hashable {
    let id: Int
    let requesterID: Int
    let title: String
    let description: String
    let location: String
    let preferredDatetime: Date?
    let reward: Int
    let language: String
    let status: String
    let createdAt: Date?
    let requester: Requester?

    enum CodingKeys: String, CodingKey {
        case id
        case requesterID = "requester_id"
        case title
        case description
        case location
        case preferredDatetime = "preferred_datetime"
        case reward
        case language
        case status
        case createdAt = "created_at"
        case requester
    }
}

struct Requester: Identifiable, Decodable, Hashable {
    let id: Int
    let uid: String?
    let name: String
    let role: String?
    let languages: [String]
    let residencePrefecture: String?

    enum CodingKeys: String, CodingKey {
        case id
        case uid
        case name
        case role
        case languages
        case residencePrefecture = "residence_prefecture"
    }
}

struct HelpRequestDraft: Encodable {
    var title: String
    var description: String
    var location: String
    var preferredDatetime: Date
    var reward: Int
    var language: String

    enum CodingKeys: String, CodingKey {
        case title
        case description
        case location
        case preferredDatetime = "preferred_datetime"
        case reward
        case language
    }
}
